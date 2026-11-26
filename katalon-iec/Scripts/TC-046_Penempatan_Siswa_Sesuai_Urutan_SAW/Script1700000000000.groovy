import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('admin', 'admin01', 'Admin@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/admin/penempatan-siswa')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_Penempatan/heading_Penempatan'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_Penempatan/select_kelompok'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_Penempatan/btn_Tampilkan'))
WebUI.closeBrowser()
