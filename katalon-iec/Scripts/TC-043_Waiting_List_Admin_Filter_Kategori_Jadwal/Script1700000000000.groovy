import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('admin', 'admin01', 'Admin@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/admin/waiting-list')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_WaitingList/heading_Waiting_List'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_WaitingList/select_kategori'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_WaitingList/select_jadwal'))
WebUI.selectOptionByIndex(findTestObject('Object Repository/Page_Admin_WaitingList/select_kategori'), 1)
WebUI.click(findTestObject('Object Repository/Page_Admin_WaitingList/btn_terapkan'))
WebUI.delay(1)
WebUI.waitForPageLoad(10)
WebUI.click(findTestObject('Object Repository/Page_Admin_WaitingList/btn_reset'))
WebUI.waitForPageLoad(10)
WebUI.closeBrowser()
