import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('admin', 'admin01', 'Admin@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/admin/calon-siswa')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_CalonSiswa/heading_Calon_Siswa'))
WebUI.selectOptionByValue(findTestObject('Object Repository/Page_Admin_CalonSiswa/select_filter_status'), 'Menunggu Pembayaran', false)
WebUI.click(findTestObject('Object Repository/Page_Admin_CalonSiswa/btn_terapkan_filter'))
WebUI.delay(1)
WebUI.waitForPageLoad(10)
WebUI.verifyMatch(WebUI.getUrl(), '.*status=Menunggu\\+Pembayaran.*', true)
WebUI.closeBrowser()
